-- ============================================================
--  Findoraa CRM — Seed Data (Multi-Tenant)
--  Passwords for all users: Password123
--  (bcrypt $2y$12$ rounds — pre-hashed)
-- ============================================================

USE `findoraa_crm`;
SET FOREIGN_KEY_CHECKS = 0;

-- ── 0. COMPANIES (3 demo companies) ──────────────────────────
-- Each company has its own isolated data
INSERT INTO `companies` (`id`, `name`, `email`, `phone`, `is_active`, `created_at`) VALUES
(1, 'FINDORAA Main', 'company@findoraa.com', '201001234567', 1, NOW()),
(2, 'Real Estate Pro', 'admin@realestateproject.com', '201112345678', 1, NOW()),
(3, 'Elite Properties', 'info@eliteproperties.com', '201223456789', 1, NOW());

-- ── 1. SUBSCRIPTION PLANS (Already seeded in migration) ──────
-- These are system-wide and shared across companies

-- ── 2. SUBSCRIPTIONS (One per company, 30 days active) ──────
INSERT INTO `subscriptions` (`company_id`, `plan_id`, `start_date`, `end_date`, `status`, `created_at`) VALUES
(1, 2, CURDATE(), DATE_ADD(CURDATE(), INTERVAL 30 DAY), 'active', NOW()),  -- Pro plan
(2, 1, CURDATE(), DATE_ADD(CURDATE(), INTERVAL 30 DAY), 'active', NOW()),  -- Basic plan
(3, 3, CURDATE(), DATE_ADD(CURDATE(), INTERVAL 30 DAY), 'active', NOW());  -- Enterprise plan

-- ── 3. PAYMENTS (One per subscription, marked as paid) ──────
INSERT INTO `payments` (`company_id`, `subscription_id`, `amount`, `status`, `payment_method`, `transaction_ref`, `created_at`) VALUES
(1, 1, 79.99,  'paid', 'fake_card', 'TXN-1-' . UNIX_TIMESTAMP() . '-1234', NOW()),
(2, 2, 29.99,  'paid', 'fake_card', 'TXN-2-' . UNIX_TIMESTAMP() . '-2345', NOW()),
(3, 3, 199.99, 'paid', 'fake_card', 'TXN-3-' . UNIX_TIMESTAMP() . '-3456', NOW());

-- ── 4. USERS (Grouped by company) ────────────────────────────
-- Company 1 users
INSERT INTO `users` (`id`, `name`, `email`, `password_hash`, `role`, `company_id`, `is_active`, `created_at`) VALUES
(1, 'Ahmed Samy',   'admin@findoraa.com',        '$2y$12$4C.v49fcITQbVK/iShb2.uaZJenT6RBEWGOPBFSPlzfpyIAvKId3.', 'admin', 1, 1, NOW()),
(2, 'Sara Hassan',  'hr@findoraa.com',           '$2y$12$4C.v49fcITQbVK/iShb2.uaZJenT6RBEWGOPBFSPlzfpyIAvKId3.', 'hr',    1, 1, NOW()),
(3, 'Omar Khalil',  'agent@findoraa.com',        '$2y$12$4C.v49fcITQbVK/iShb2.uaZJenT6RBEWGOPBFSPlzfpyIAvKId3.', 'agent', 1, 1, NOW());

-- Company 2 users
INSERT INTO `users` (`id`, `name`, `email`, `password_hash`, `role`, `company_id`, `is_active`, `created_at`) VALUES
(4, 'Mohamed Ali',  'admin@realestateproject.com', '$2y$12$4C.v49fcITQbVK/iShb2.uaZJenT6RBEWGOPBFSPlzfpyIAvKId3.', 'admin', 2, 1, NOW()),
(5, 'Fatima Ahmed', 'hr@realestateproject.com',    '$2y$12$4C.v49fcITQbVK/iShb2.uaZJenT6RBEWGOPBFSPlzfpyIAvKId3.', 'hr',    2, 1, NOW());

-- Company 3 users
INSERT INTO `users` (`id`, `name`, `email`, `password_hash`, `role`, `company_id`, `is_active`, `created_at`) VALUES
(6, 'Hassan Noor',  'admin@eliteproperties.com', '$2y$12$4C.v49fcITQbVK/iShb2.uaZJenT6RBEWGOPBFSPlzfpyIAvKId3.', 'admin', 3, 1, NOW()),
(7, 'Noor Karim',   'agent@eliteproperties.com', '$2y$12$4C.v49fcITQbVK/iShb2.uaZJenT6RBEWGOPBFSPlzfpyIAvKId3.', 'agent', 3, 1, NOW());

-- ── 5. EMPLOYEES (Grouped by company) ──────────────────────────
-- Company 1
INSERT INTO `employees` (`company_id`, `user_id`, `name`, `email`, `phone`, `role_title`, `commission_rate`, `status`, `created_at`) VALUES
(1, 1, 'Ahmed Samy',   'ahmed@findoraa.com',   '01001234567', 'Sales Manager',        3.00, 'active', NOW()),
(1, 3, 'Omar Khalil',  'omar@findoraa.com',    '01112345678', 'Senior Sales Agent',   2.50, 'active', NOW()),
(1, NULL, 'Mona Adel', 'mona@findoraa.com',    '01223456789', 'Sales Agent',          2.00, 'active', NOW());

-- Company 2
INSERT INTO `employees` (`company_id`, `user_id`, `name`, `email`, `phone`, `role_title`, `commission_rate`, `status`, `created_at`) VALUES
(2, 4, 'Mohamed Ali',  'ali@realestateproject.com',   '01334567890', 'Project Manager',     2.75, 'active', NOW()),
(2, NULL, 'Youssef Hassan', 'youssef@realestateproject.com', '01445678901', 'Agent',    2.00, 'active', NOW());

-- Company 3
INSERT INTO `employees` (`company_id`, `user_id`, `name`, `email`, `phone`, `role_title`, `commission_rate`, `status`, `created_at`) VALUES
(3, 6, 'Hassan Noor', 'hassan@eliteproperties.com', '01556789012', 'Senior Manager',     3.50, 'active', NOW()),
(3, 7, 'Noor Karim',  'noor@eliteproperties.com',   '01667890123', 'Sales Agent',        2.50, 'active', NOW());

-- ── 6. PROJECTS (Grouped by company) ───────────────────────────
-- Company 1 projects
INSERT INTO `projects` (`company_id`, `name`, `location`, `description`, `created_by`, `created_at`) VALUES
(1, 'Creek Town',    'New Cairo',    'Premium waterfront apartments in New Cairo near AUC.', 1, NOW()),
(1, 'Palm Hills',    '6th October',  'Luxury villas and apartments in the heart of 6th October.', 1, NOW()),
(1, 'Zayed Heights', 'Sheikh Zayed', 'Modern residences with stunning views in Sheikh Zayed.', 1, NOW());

-- Company 2 projects
INSERT INTO `projects` (`company_id`, `name`, `location`, `description`, `created_by`, `created_at`) VALUES
(2, 'Downtown Plaza',  'Downtown Cairo', 'Commercial and residential mixed-use development.', 4, NOW()),
(2, 'Nile Gardens',    'Heliopolis',     'Elegant residential complex with modern amenities.', 4, NOW());

-- Company 3 projects
INSERT INTO `projects` (`company_id`, `name`, `location`, `description`, `created_by`, `created_at`) VALUES
(3, 'Elite Towers', 'New Administrative Capital', 'Ultra-luxury skyscrapers in NAC.', 6, NOW());

-- ── 7. UNITS (Grouped by company/project) ──────────────────────
-- Company 1 Units (10 total)
INSERT INTO `units` (`company_id`, `project_id`, `name`, `type`, `price`, `area_sqm`, `rooms`, `bathrooms`, `floor`, `status`, `payment_plan`, `delivery_date`, `assigned_agent_id`, `created_at`) VALUES
(1, 1, 'Creek Apt 101',   'apartment', 2500000.00, 120.00, 2, 1, 1,  'available', 'Cash / Installments', '2025 Q4', 2, NOW()),
(1, 1, 'Creek Apt 202',   'apartment', 3200000.00, 155.00, 3, 2, 2,  'pending',   'Installments 5y',     '2026 Q1', 2, NOW()),
(1, 1, 'Creek Penthouse', 'penthouse', 8500000.00, 300.00, 4, 3, 10, 'sold',      'Cash',                '2024 Q4', 1, NOW()),
(1, 2, 'Palm Villa A1',   'villa',     12000000.00, 450.00, 5, 4, NULL, 'available', 'Installments 7y', '2026 Q3', 2, NOW()),
(1, 2, 'Palm Studio 5',   'studio',     1800000.00,  55.00, 1, 1, 5,   'available', 'Cash',             '2025 Q2', 3, NOW()),
(1, 2, 'Palm Apt 301',    'apartment',  4100000.00, 180.00, 3, 2, 3,   'sold',      'Installments 5y',  '2024 Q3', 2, NOW()),
(1, 2, 'Palm Office B2',  'office',     3500000.00,  90.00, 2, 1, 2,   'pending',   'Cash / Lease',     '2025 Q4', 3, NOW()),
(1, 3, 'Zayed Apt 1A',    'apartment',  2900000.00, 135.00, 3, 2, 1, 'available', 'Installments 6y',  '2026 Q2', 2, NOW()),
(1, 3, 'Zayed Villa Z1',  'villa',      9500000.00, 380.00, 5, 3, NULL,'pending',  'Installments 10y', '2027 Q1', 1, NOW()),
(1, 3, 'Zayed Shop 001',  'shop',       1500000.00,  40.00, 1, 1, NULL,'sold',     'Cash',             '2024 Q2', 3, NOW());

-- Company 2 Units (5 total)
INSERT INTO `units` (`company_id`, `project_id`, `name`, `type`, `price`, `area_sqm`, `rooms`, `bathrooms`, `floor`, `status`, `payment_plan`, `delivery_date`, `assigned_agent_id`, `created_at`) VALUES
(2, 4, 'Downtown Office 1', 'office',     5000000.00, 200.00, 4, 2, 5, 'available', 'Cash', '2025 Q3', 4, NOW()),
(2, 4, 'Downtown Apt 201',  'apartment',  3500000.00, 150.00, 3, 2, 2, 'available', 'Installments 5y', '2025 Q2', 5, NOW()),
(2, 5, 'Nile Gardens Villa', 'villa',     7500000.00, 350.00, 4, 3, NULL, 'pending', 'Installments 8y', '2026 Q1', 4, NOW()),
(2, 5, 'Nile Apt 101',      'apartment',  2800000.00, 130.00, 2, 1, 1, 'sold', 'Cash', '2024 Q4', 5, NOW()),
(2, 5, 'Nile Studio A',     'studio',     1400000.00, 50.00, 1, 1, 2, 'available', 'Cash', '2025 Q1', 4, NOW());

-- Company 3 Units (3 total)
INSERT INTO `units` (`company_id`, `project_id`, `name`, `type`, `price`, `area_sqm`, `rooms`, `bathrooms`, `floor`, `status`, `payment_plan`, `delivery_date`, `assigned_agent_id`, `created_at`) VALUES
(3, 6, 'Elite Tower Penthouse',  'penthouse', 15000000.00, 500.00, 5, 4, 40, 'available', 'Cash', '2026 Q2', 6, NOW()),
(3, 6, 'Elite Tower Apt Suite',  'apartment', 8000000.00, 280.00, 3, 2, 35, 'available', 'Installments 10y', '2026 Q1', 7, NOW()),
(3, 6, 'Elite Tower Office Tower', 'office',  12000000.00, 400.00, 6, 3, 30, 'pending', 'Lease or Sale', '2026 Q3', 6, NOW());

-- ── 8. CLIENTS (Grouped by company) ────────────────────────────
-- Company 1
INSERT INTO `clients` (`company_id`, `name`, `email`, `phone`, `address`, `notes`, `assigned_agent_id`, `created_at`) VALUES
(1, 'Karim Mansour',  'karim@email.com',   '01001111111', 'Heliopolis, Cairo',  'Interested in apartments', 2, NOW()),
(1, 'Dina El-Sayed',  'dina@email.com',    '01002222222', 'Maadi, Cairo',       'Looking for family villa', 2, NOW()),
(1, 'Hassan Ibrahim', 'hassan@email.com',  '01003333333', 'New Cairo',          'Cash buyer, wants penthouse', 2, NOW()),
(1, 'Nour Abdallah',  'nour@email.com',    '01004444444', 'Zamalek, Cairo',     'Budget 3–5M', 2, NOW()),
(1, 'Tarek Fouad',    'tarek@email.com',   '01005555555', '6th October',        'Interested in Palm Hills', 2, NOW());

-- Company 2
INSERT INTO `clients` (`company_id`, `name`, `email`, `phone`, `address`, `notes`, `assigned_agent_id`, `created_at`) VALUES
(2, 'Sherif Ahmed',   'sherif@email.com',  '01116666666', 'Zamalek', 'Commercial property buyer', 4, NOW()),
(2, 'Layla Khaled',   'layla@email.com',   '01227777777', 'Garden City', 'Residential interest', 5, NOW());

-- Company 3
INSERT INTO `clients` (`company_id`, `name`, `email`, `phone`, `address`, `notes`, `assigned_agent_id`, `created_at`) VALUES
(3, 'Amira Noor',     'amira@email.com',   '01338888888', 'Heliopolis', 'Premium properties', 6, NOW()),
(3, 'Ibrahim Salah',  'ibrahim@email.com', '01449999999', 'Maadi', 'Corporate buyer', 7, NOW());

-- ── 9. CUSTOMERS (Grouped by company) ──────────────────────────
-- Sample customers per company (similar structure to clients)
INSERT INTO `customers` (`company_id`, `name`, `email`, `phone`, `budget_min`, `budget_max`, `preferred_location`, `preferred_type`, `assigned_agent_id`, `created_at`) VALUES
(1, 'Customer A1', 'cust1@email.com', '01550000001', 1000000, 5000000, 'New Cairo', 'apartment', 2, NOW()),
(2, 'Customer B1', 'cust2@email.com', '01560000002', 2000000, 8000000, 'Downtown', 'office', 4, NOW()),
(3, 'Customer C1', 'cust3@email.com', '01570000003', 5000000, 20000000, 'NAC', 'penthouse', 6, NOW());

-- ── 10. DEALS (Grouped by company) ──────────────────────────────
INSERT INTO `deals` (`company_id`, `unit_id`, `client_id`, `customer_id`, `agent_id`, `amount`, `commission_amount`, `notes`, `deal_date`, `status`, `created_at`) VALUES
(1, 3, 3, NULL, 1, 8500000.00, 255000.00, 'Cash purchase. Signed March 2024.', '2024-03-15', 'active', NOW()),
(1, 6, 1, NULL, 2, 4100000.00, 102500.00, 'Installment plan approved.', '2024-06-20', 'active', NOW()),
(1, 10, 5, NULL, 3, 1500000.00, 30000.00, 'Quick cash sale.', '2024-09-01', 'active', NOW()),
(2, 4, 1, NULL, 4, 2800000.00, 70000.00, 'Downtown commercial', '2024-04-10', 'active', NOW()),
(3, 1, 1, NULL, 6, 8000000.00, 280000.00, 'NAC luxury apartment', '2024-05-15', 'active', NOW());

-- ── 11. NOTIFICATIONS (Grouped by company) ─────────────────────
INSERT INTO `notifications` (`company_id`, `user_id`, `type`, `title`, `body`, `is_read`, `related_id`, `related_type`, `created_at`) VALUES
(1, 1, 'deal', 'New Deal Closed', 'Omar Khalil closed a deal for Palm Apt 301.', 0, 2, 'deal', NOW()),
(1, 1, 'deal', 'Deal Logged', 'Mona Adel logged a deal for Zayed Shop 001.', 0, 3, 'deal', NOW()),
(1, 1, 'system', 'Welcome', 'Your CRM is set up and ready.', 1, NULL, NULL, NOW()),
(2, 4, 'deal', 'Deal Alert', 'New deal recorded in your account.', 0, 1, 'deal', NOW()),
(3, 6, 'project', 'Project Alert', 'Elite Towers project is active.', 0, 6, 'project', NOW());

-- ── 12. CALENDAR EVENTS (Grouped by company) ───────────────────
INSERT INTO `calendar_events` (`company_id`, `created_by`, `agent_id`, `title`, `description`, `event_date`, `event_time`, `created_at`) VALUES
(1, 1, 1, 'Q3 Sales Review', 'Review targets and goals.', DATE_ADD(CURDATE(), INTERVAL 3 DAY), '10:00:00', NOW()),
(1, 2, NULL, 'HR Reviews', 'Monthly performance reviews.', DATE_ADD(CURDATE(), INTERVAL 10 DAY), '09:00:00', NOW()),
(2, 4, 4, 'Client Meeting', 'Downtown property walkthrough.', DATE_ADD(CURDATE(), INTERVAL 5 DAY), '14:00:00', NOW()),
(3, 6, 7, 'NAC Property Tour', 'Elite Towers showcase.', DATE_ADD(CURDATE(), INTERVAL 7 DAY), '11:00:00', NOW());

SET FOREIGN_KEY_CHECKS = 1;

-- ============================================================
--  HOW TO USE:
--  1. Run migration_multitenant.sql FIRST (creates tables and adds company_id)
--  2. Run schema.sql (creates base tables if not exists)
--  3. Run this file (seed.sql) to populate demo data
--  4. Login with:
--
--  COMPANY 1 (FINDORAA Main):
--     admin@findoraa.com         / Password123 → admin
--     hr@findoraa.com            / Password123 → hr
--     agent@findoraa.com         / Password123 → agent
--
--  COMPANY 2 (Real Estate Pro):
--     admin@realestateproject.com / Password123 → admin
--     hr@realestateproject.com    / Password123 → hr
--
--  COMPANY 3 (Elite Properties):
--     admin@eliteproperties.com   / Password123 → admin
--     agent@eliteproperties.com   / Password123 → agent
--
--  ⚠️ IMPORTANT: Generate real bcrypt hashes for production:
--  php -r "echo password_hash('Password123', PASSWORD_BCRYPT);"
-- ============================================================
