-- ============================================================
-- KaajBondhu - DEMO DATA (FICTIONAL - for competition demo only)
-- Every profile below is fictional and flagged is_demo = 1.
-- They are labelled in the UI as:
--   "Fictional Demo Profile – Not a Real Service Provider"
-- Never presented as verified real workers (verification_status = 'pending').
-- Do NOT import this file on a live production database.
-- Password for all demo accounts: Demo@1234 (change/remove after demo)
-- ============================================================

USE kaajbondhu_db;

-- Enable competition demo mode when demo data is imported
INSERT INTO settings (setting_key, setting_value) VALUES ('demo_mode', '1')
ON DUPLICATE KEY UPDATE setting_value = '1';

-- Demo users (password_hash generated via PHP password_hash('Demo@1234', PASSWORD_DEFAULT))
INSERT INTO users (id, name, mobile, email, password_hash, role, status) VALUES
  (9001, 'Demo Resident (Fictional)', '9000000001', 'demo.user@example.invalid', '$2y$12$GDuzfCxKR54xwFZKMGlFr.yCt2/9Kfve0Z7CCZaZoyFEQH.mX7m9C', 'user', 'active'),
  (9002, 'Arjun Mondal (Demo)', '9000000002', 'demo.plumber@example.invalid', '$2y$12$GDuzfCxKR54xwFZKMGlFr.yCt2/9Kfve0Z7CCZaZoyFEQH.mX7m9C', 'worker', 'active'),
  (9003, 'Subrata Das (Demo)', '9000000003', 'demo.electrician@example.invalid', '$2y$12$GDuzfCxKR54xwFZKMGlFr.yCt2/9Kfve0Z7CCZaZoyFEQH.mX7m9C', 'worker', 'active'),
  (9004, 'Ratan Mahato (Demo)', '9000000004', 'demo.carpenter@example.invalid', '$2y$12$GDuzfCxKR54xwFZKMGlFr.yCt2/9Kfve0Z7CCZaZoyFEQH.mX7m9C', 'worker', 'active'),
  (9005, 'Bikash Bera (Demo)', '9000000005', 'demo.painter@example.invalid', '$2y$12$GDuzfCxKR54xwFZKMGlFr.yCt2/9Kfve0Z7CCZaZoyFEQH.mX7m9C', 'worker', 'active'),
  (9006, 'Tapas Jana (Demo)', '9000000006', 'demo.mason@example.invalid', '$2y$12$GDuzfCxKR54xwFZKMGlFr.yCt2/9Kfve0Z7CCZaZoyFEQH.mX7m9C', 'worker', 'active'),
  (9007, 'Mita Patra (Demo)', '9000000007', 'demo.cleaning@example.invalid', '$2y$12$GDuzfCxKR54xwFZKMGlFr.yCt2/9Kfve0Z7CCZaZoyFEQH.mX7m9C', 'worker', 'active')
ON DUPLICATE KEY UPDATE name = VALUES(name), password_hash = VALUES(password_hash);

-- Demo worker profiles (is_demo = 1, verification_status = 'pending' so never represented as verified real workers)
INSERT INTO workers (id, user_id, category_id, village, post_office, pin_code, block, town, district, state, country, experience, daily_wage, skills, description, verification_status, contact_visibility, is_demo) VALUES
  (9001, 9002, (SELECT id FROM categories WHERE slug='plumber'), 'Balichak (Demo)', 'Balichak PO', '721124', 'Debra', 'Debra', 'Paschim Medinipur', 'West Bengal', 'India', 8, 600.00, 'Tap repair, PVC pipe fitting, overhead tank line, bathroom fittings', 'Fictional demo plumber profile created for competition demonstration only.', 'pending', 'request_only', 1),
  (9002, 9003, (SELECT id FROM categories WHERE slug='electrician'), 'Radhamohanpur (Demo)', 'Radhamohanpur PO', '721160', 'Debra', 'Debra', 'Paschim Medinipur', 'West Bengal', 'India', 6, 550.00, 'House wiring, ceiling fan repair, switchboard replacement, LED lights', 'Fictional demo electrician profile created for competition demonstration only.', 'pending', 'request_only', 1),
  (9003, 9004, (SELECT id FROM categories WHERE slug='carpenter'), 'Chakshyampur (Demo)', 'Debra Bazar PO', '721126', 'Debra', 'Debra', 'Paschim Medinipur', 'West Bengal', 'India', 10, 650.00, 'Door lock fitting, wooden window repair, bed & almirah repair', 'Fictional demo carpenter profile created for competition demonstration only.', 'pending', 'request_only', 1),
  (9004, 9005, (SELECT id FROM categories WHERE slug='painter'), 'Golgram (Demo)', 'Golgram PO', '721136', 'Debra', 'Kharagpur', 'Paschim Medinipur', 'West Bengal', 'India', 5, 500.00, 'Interior & exterior wall painting, primer, wall putty finishing', 'Fictional demo painter profile created for competition demonstration only.', 'pending', 'request_only', 1),
  (9005, 9006, (SELECT id FROM categories WHERE slug='mason'), 'Bhabanipur (Demo)', 'Debra Bazar PO', '721126', 'Debra', 'Debra', 'Paschim Medinipur', 'West Bengal', 'India', 12, 700.00, 'Brick masonry, wall plastering, floor tiles, boundary wall repair', 'Fictional demo mason profile created for competition demonstration only.', 'pending', 'request_only', 1),
  (9006, 9007, (SELECT id FROM categories WHERE slug='cleaning'), 'Debra Bazar (Demo)', 'Debra Bazar PO', '721126', 'Debra', 'Debra', 'Paschim Medinipur', 'West Bengal', 'India', 4, 400.00, 'House cleaning, courtyard & water tank surroundings cleaning', 'Fictional demo cleaning worker profile created for competition demonstration only.', 'pending', 'hidden', 1)
ON DUPLICATE KEY UPDATE description = VALUES(description), is_demo = 1, verification_status = 'pending';

-- Demo availability: diverse statuses & dates
INSERT INTO availability (worker_id, available_date, status, start_time, end_time, daily_wage, note) VALUES
  (9001, CURDATE(), 'available', '09:00:00', '17:00:00', 600.00, 'Demo availability - full day'),
  (9001, DATE_ADD(CURDATE(), INTERVAL 1 DAY), 'partial', '09:00:00', '13:00:00', 600.00, 'Demo availability - morning slot'),
  (9002, CURDATE(), 'available', '08:00:00', '18:00:00', 550.00, 'Demo availability - full day'),
  (9003, CURDATE(), 'not_available', NULL, NULL, 650.00, 'Demo - booked today'),
  (9003, DATE_ADD(CURDATE(), INTERVAL 1 DAY), 'available', '09:00:00', '17:00:00', 650.00, 'Demo availability - tomorrow'),
  (9004, CURDATE(), 'available', '09:00:00', '17:00:00', 500.00, 'Demo availability'),
  (9005, CURDATE(), 'partial', '10:00:00', '16:00:00', 700.00, 'Demo availability - afternoon'),
  (9006, CURDATE(), 'available', '08:30:00', '14:30:00', 400.00, 'Demo availability')
ON DUPLICATE KEY UPDATE status = VALUES(status), start_time = VALUES(start_time), end_time = VALUES(end_time);
