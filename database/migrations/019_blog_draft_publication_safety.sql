-- Preserve published journal content while editors prepare drafts or scheduled revisions.
ALTER TABLE blog_post_revisions
 ADD COLUMN revision_status ENUM('draft','scheduled','published') NOT NULL DEFAULT 'published' AFTER snapshot_json,
 ADD KEY idx_blog_revision_state (post_id,language_id,revision_status,revision_no);

ALTER TABLE scheduled_content
 ADD COLUMN payload_json MEDIUMTEXT NULL AFTER scheduled_at;
