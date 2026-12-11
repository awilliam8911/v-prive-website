-- Complete the destination catalogue with all missing ISO 3166-1 entries.
-- Countries are available for enquiry; service/booking availability is still confirmed per request.
INSERT IGNORE INTO countries (iso2,name,region,availability,featured,status) VALUES
('AQ','Antarctica','Antarctica','requires_confirmation',0,'published'),
('RE','Réunion','Africa','requires_confirmation',0,'published'),
('BV','Bouvet Island','Antarctica','requires_confirmation',0,'published'),
('CC','Cocos (Keeling) Islands','Asia','requires_confirmation',0,'published'),
('CX','Christmas Island','Asia','requires_confirmation',0,'published'),
('HM','Heard Island and McDonald Islands','Antarctica','requires_confirmation',0,'published'),
('IO','British Indian Ocean Territory','Africa','requires_confirmation',0,'published'),
('KP','North Korea','Asia','requires_confirmation',0,'published'),
('PN','Pitcairn Islands','Oceania','requires_confirmation',0,'published'),
('SH','Saint Helena, Ascension and Tristan da Cunha','Africa','requires_confirmation',0,'published'),
('TF','French Southern Territories','Antarctica','requires_confirmation',0,'published'),
('UM','United States Minor Outlying Islands','Oceania','requires_confirmation',0,'published'),
('YT','Mayotte','Africa','requires_confirmation',0,'published');

-- Make every previously "Coming Soon" destination selectable for enquiries.
-- Existing verified Available destinations remain Available; every other published country remains requestable for an enquiry.
UPDATE countries
SET availability='requires_confirmation'
WHERE status='published' AND availability IN ('coming_soon','unavailable');
