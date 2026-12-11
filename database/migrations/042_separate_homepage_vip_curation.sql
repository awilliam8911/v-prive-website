-- Separate homepage VIP curation from the directory's generic featured ordering.
ALTER TABLE profiles
  ADD COLUMN is_vip TINYINT(1) NOT NULL DEFAULT 0 AFTER is_featured,
  ADD COLUMN vip_sort_order INT NOT NULL DEFAULT 0 AFTER is_vip;

-- Preserve the twelve established homepage VIP selections and their visible order.
UPDATE profiles
SET is_vip=1,
    vip_sort_order=CASE slug
      WHEN 'angel' THEN 10
      WHEN 'anna' THEN 20
      WHEN 'chloe' THEN 30
      WHEN 'ella' THEN 40
      WHEN 'emily' THEN 50
      WHEN 'emma' THEN 60
      WHEN 'jenny' THEN 70
      WHEN 'lizzy' THEN 80
      WHEN 'monica' THEN 90
      WHEN 'nicole' THEN 100
      WHEN 'nina' THEN 110
      WHEN 'tina' THEN 120
      ELSE vip_sort_order
    END
WHERE slug IN ('angel','anna','chloe','ella','emily','emma','jenny','lizzy','monica','nicole','nina','tina');
