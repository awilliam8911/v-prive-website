-- Allow one combined, signed model verification and consent PDF to back four independently reviewed evidence records.
-- Existing safeguarding records and media remain unchanged.
ALTER TABLE private_media_assets
  MODIFY media_class ENUM('private_gallery','identity_evidence','age_evidence','consent_evidence','other_safeguarding','combined_evidence') NOT NULL;
