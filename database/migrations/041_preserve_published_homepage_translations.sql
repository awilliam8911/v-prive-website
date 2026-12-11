-- Keep the currently published homepage translation live while a replacement is drafted and reviewed.
ALTER TABLE homepage_block_translations
  ADD COLUMN published_revision_no INT UNSIGNED NULL AFTER published_at,
  ADD COLUMN published_title VARCHAR(220) NULL AFTER published_revision_no,
  ADD COLUMN published_eyebrow VARCHAR(120) NULL AFTER published_title,
  ADD COLUMN published_body MEDIUMTEXT NULL AFTER published_eyebrow,
  ADD COLUMN published_button_label VARCHAR(120) NULL AFTER published_body,
  ADD COLUMN published_button_url VARCHAR(500) NULL AFTER published_button_label;

-- Preserve the last approved public translation as a stable snapshot before editors make new drafts.
UPDATE homepage_block_translations
SET published_revision_no=revision_no,
    published_title=title,
    published_eyebrow=eyebrow,
    published_body=body,
    published_button_label=button_label,
    published_button_url=button_url
WHERE translation_status='published' AND published_revision_no IS NULL;
