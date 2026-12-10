-- Establish structured, private-by-default business identity data.
-- Remove the historic placeholder address from every restorable snapshot so it cannot be republished.
UPDATE site_chrome_config
SET draft_json=JSON_SET(draft_json,'$.footer.address','','$.footer.show_address',false,'$.footer.addresses',JSON_ARRAY(),'$.identity',JSON_OBJECT('business_name','','legal_name','','logo_alt','Velora Prive','favicon_url','','addresses',JSON_OBJECT())),
    published_json=JSON_SET(published_json,'$.footer.address','','$.footer.show_address',false,'$.footer.addresses',JSON_ARRAY(),'$.identity',JSON_OBJECT('business_name','','legal_name','','logo_alt','Velora Prive','favicon_url','','addresses',JSON_OBJECT()))
WHERE id=1;
UPDATE site_chrome_revisions
SET snapshot=JSON_SET(snapshot,'$.footer.address','','$.footer.show_address',false,'$.footer.addresses',JSON_ARRAY(),'$.identity',JSON_OBJECT('business_name','','legal_name','','logo_alt','Velora Prive','favicon_url','','addresses',JSON_OBJECT()))
WHERE JSON_VALID(snapshot)=1;
