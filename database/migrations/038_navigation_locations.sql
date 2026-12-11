-- Add independently managed responsive and multi-column navigation locations.
INSERT IGNORE INTO navigation_menus(menu_key,name) VALUES
('primary_mobile','Mobile primary navigation'),
('header_secondary','Header utility navigation'),
('footer_column_1','Footer · Explore'),
('footer_column_2','Footer · Information'),
('footer_column_3','Footer · Services'),
('footer_column_4','Footer · Connect');
