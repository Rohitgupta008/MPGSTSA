-- Made-up people for testing. Never put real members here: this repository is public.
SET NAMES utf8mb4;
INSERT INTO members (member_no, name, email, designation, posting, role, status) VALUES
('TEST-001', 'Test Member',            'member@example.com',    'State Tax Officer',              'Test Circle 1', 'member',            'active'),
('TEST-002', 'Test Treasurer',         'treasurer@example.com', 'Assistant Commissioner',         'Test Circle 2', 'treasurer',         'active'),
('TEST-003', 'Test General Secretary', 'gs@example.com',        'Deputy Commissioner',            'Test Division', 'general_secretary', 'active'),
('TEST-004', 'Test President',         'president@example.com', 'Joint Commissioner',             'Test Division', 'president',         'active'),
('TEST-005', 'Test Former Member',     'former@example.com',    'State Tax Officer',              'Test Circle 3', 'member',            'inactive');
